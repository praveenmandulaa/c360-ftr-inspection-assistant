import pytest
from main import Context,run,tool,app
from fastapi.testclient import TestClient
@pytest.mark.parametrize('n',range(1031,1038))
def test_mock(n):
    ctx=Context(inspection={'id':f'INS-24-{n}','activity':'test'},template={},taxonomy=[])
    r=run(ctx,'mock','mock-prototype')
    assert len(r['calls'])==(2 if n==1037 else 1)
    assert (r['suggestion'] is None)==(n==1037)
    assert len(r['trace'])==3*len(r['calls'])
def test_scope():
    with pytest.raises(ValueError): tool(Context(inspection={'id':'a'},template={},taxonomy=[]),'get_inspection',{'id':'b'})
def test_auth(monkeypatch):
    monkeypatch.setenv('AI_INTERNAL_KEY','test-secret')
    assert TestClient(app).post('/internal/draft',json={'inspection':{},'template':{},'taxonomy':[]}).status_code==401
